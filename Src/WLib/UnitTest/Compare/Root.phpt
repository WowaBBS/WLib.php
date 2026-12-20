<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Configured comparer: a node of the rule tree.
//
//   $Types  - type name => comparer (overrides of DefaultTypes())
//   $Fields - exact key => comparer; Fields['*'] is the fallback for an
//             unlisted key. A dotted key is split into nested nodes,
//             so 'Items.*.Qty' builds Items -> '*' -> Qty.
//
// Fields are inherited by nested values (like a CSS descendant rule)
// until a nested T_Root starts its own scope. When no rule is found,
// ByField returns the node itself (leaf fallback from T_Compare).
// Default comparers are shared (DefaultTypes()) and created once per
// process, so a comparison itself creates no objects.

Class T_Root Extends \WLib\UnitTest\T_Compare
{
  Static $Default    =Null; // shared default comparers
  Static $DefaultRoot=Null; // shared default root

  Var $Types =[]; // type name => comparer, overrides of DefaultTypes()
  Var $Fields=[]; // key => comparer; '*' => any unlisted key; 'A.B' => nested

  Function __Construct(Array $Args=[])
  {
    Self::DefaultTypes();
    $this->_ApplyArgs($Args);
  }

  Static Function Default():Self
  {
    Return Self::$DefaultRoot??=New Self();
  }

  Static Function DefaultTypes():Array
  {
    If(Self::$Default!==Null)
      Return Self::$Default;

    $Identity=New T_Identity();
    $Number  =New T_Number  ();
    $String  =New T_String  ();
    $Array   =New T_Array   ();
    $Object  =New T_Object  ();
    $Any     =New T_Any     ();

    Return Self::$Default=[
      'Int'     =>$Number  ,
      'Float'   =>$Number  ,
      'String'  =>$String  ,
      'Bool'    =>$Identity,
      'Null'    =>$Identity,
      'Array'   =>$Array   ,
      'Object'  =>$Object  ,
      'Resource'=>$Identity,
      'Identity'=>$Identity,
      'Default' =>$Identity,
      'Any'     =>$Any     ,
    ];
  }

  //****************************************************************
  // Lookups

  Function ByType(String $Type):\WLib\UnitTest\T_Compare
  {
    $Default=Self::DefaultTypes();
    Return $this->Types[$Type]?? ($Default[$Type]?? $Default['Default']);
  }

  Function ByField(String $Name):\WLib\UnitTest\T_Compare
  {
    Return $this->Fields[$Name]?? $this->Fields['*']?? Parent::ByField($Name);
  }

  Function TypeName($Value):String
  {
    Return Match(GetType($Value))
    {
      'integer' =>'Int'    ,
      'double'  =>'Float'  ,
      'string'  =>'String' ,
      'boolean' =>'Bool'   ,
      'NULL'    =>'Null'   ,
      'array'   =>'Array'  ,
      'object'  =>'Object' ,
      default   =>'Other'  ,
    };
  }

  //****************************************************************
  // Dispatch

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root):T_Diff
  {
    $Cmp=$this->ByType($this->TypeName($Expected));
    Return $Cmp->_Compare($Expected, $Actual, $Path, $Seen, $this);
  }

  //****************************************************************
  // Configuration

  Protected Function _ApplyArgs(Array $Args):Void
  {
    ForEach($Args As $Key=>$Value)
      If(!In_Array($Key, ['Types', 'Fields', 'Skip']))
        $this->_Option($Key, $Value);
    ForEach(['Types', 'Fields', 'Skip'] As $Key)
      If(IsSet($Args[$Key]))
        $this->_Option($Key, $Args[$Key]);
  }

  Protected Function _Option(String $Key, $Value):Void
  {
    Match($Key)
    {
      'Delta'         =>$this->_SetOption(['Int', 'Float']          , 'Delta'        , $Value),
      'Strict'        =>$this->_SetOption(['Int', 'Float', 'String'], 'Strict'       , $Value),
      'CaseSensitive' =>$this->_SetOption(['String']               , 'CaseSensitive', $Value),
      'Trim'          =>$this->_SetOption(['String']               , 'Trim'         , $Value),
      'Identity'      =>$this->_SetOption(['Object']               , 'Identity'     , $Value),
      'Types'         =>$this->_ApplyRules( $this->Types , $Value),
      'Fields'        =>$this->_ApplyFields($this->Fields, $Value),
      'Skip'          =>$this->_ApplySkip  ($Value),
      default         =>Null,
    };
  }

  Protected Function _SetOption(Array $Types, String $Field, $Value):Void
  {
    $Clones=[];
    ForEach($Types As $Type)
    {
      $Cmp=$this->ByType($Type);
      If(!Property_Exists($Cmp, $Field))
        Continue;
      $Id=Spl_Object_Id($Cmp);
      $Cmp=$Clones[$Id]??=Clone $Cmp;
      $Cmp->$Field=$Value;
      $this->Types[$Type]=$Cmp;
    }
  }

  Protected Function _ApplyRules(Array &$List, Array $Rules):Void
  {
    ForEach($Rules As $Name=>$Rule)
      $List[$Name]=$this->_MakeComparer($Rule);
  }

  Protected Function _ApplyFields(Array &$List, Array $Rules):Void
  {
    ForEach($Rules As $Name=>$Rule)
      $this->_SetField($List, Explode('.', (String)$Name), $Rule);
  }

  Protected Function _SetField(Array &$List, Array $Parts, $Rule):Void
  {
    $Key=Array_Shift($Parts);
    If(!$Parts)
    {
      $List[$Key]=$this->_MakeComparer($Rule);
      Return;
    }
    $Node=$List[$Key]?? Null;
    If($Node)
    {
      If(!($Node InstanceOf T_Root))
        Throw New \InvalidArgumentException('Field "'.$Key.'" is not a rule node');
    }
    Else
    {
      $Node=Self::Root(['Types'=>$this->Types]);
      $List[$Key]=$Node;
    }
    $Node->_SetField($Node->Fields, $Parts, $Rule);
  }

  Protected Function _ApplySkip(Array $Names):Void
  {
    ForEach($Names As $Name)
      $this->Fields[$Name]=Self::Any();
  }

  Protected Function _MakeComparer($Rule):\WLib\UnitTest\T_Compare
  {
    If($Rule InstanceOf \WLib\UnitTest\T_Compare)
      Return $Rule;
    If(Is_String($Rule))
      Return $this->ByType($Rule);
    If(Is_Array($Rule))
    {
      If(IsSet($Rule['Fields']) || IsSet($Rule['Types']))
      {
        $Args=$Rule;
        $Args['Types']=Array_Merge($this->Types, $Args['Types']?? []);
        Return Self::Root($Args);
      }
      If(Is_Callable($Rule))
        Return Self::Call($Rule);
      Return Match(True)
      {
        IsSet($Rule['Delta']) || IsSet($Rule['Strict'])=>Self::Number($Rule),
        IsSet($Rule['Type'])                           =>Self::Cast($Rule['Type']),
        (Bool)($Rule['Skip']??$Rule['Any']??False)     =>Self::Any(),
        (Bool)($Rule['Identity']??False)               =>Self::Object(['Identity'=>True]),
        default                                        =>Throw New \InvalidArgumentException('Unsupported comparer rule'),
      };
    }
    If($Rule InstanceOf \Closure || Is_Callable($Rule))
      Return Self::Call($Rule);
    Throw New \InvalidArgumentException('Unsupported comparer rule');
  }

  Function With(Array $Args):Self
  {
    $Res=Clone $this;
    $Res->_ApplyArgs($Args);
    Return $Res;
  }
}
