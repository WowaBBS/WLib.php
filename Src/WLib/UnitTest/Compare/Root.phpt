<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Configured comparer: holds the rule tables and dispatches.
//
//   $Types  - type name => comparer (overrides of DefaultTypes())
//   $Fields - field/key  => comparer (name, path or '*'-pattern)
//
// Default comparers are shared (DefaultTypes()) and created once per
// process, so a comparison itself creates no objects.

Class T_Root Extends \WLib\UnitTest\T_Compare
{
  Static $Default    =Null; // shared default comparers
  Static $DefaultRoot=Null; // shared default root

  Var $Types =[]; // type name => comparer, overrides of DefaultTypes()
  Var $Fields=[]; // name/path/pattern => comparer
  Var $Regex =[]; // pattern => compiled regex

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

  Function ByField(String $Name, String $Path=''):?\WLib\UnitTest\T_Compare
  {
    $Cmp=$Path!==''? ($this->Fields[$Path]?? Null):Null;
    $Cmp??=$this->Fields[$Name]?? Null;
    If($Cmp)
      Return $Cmp;

    $Candidate=$Path!==''? $Path:$Name;
    ForEach($this->Fields As $Pattern=>$Cmp)
      If(Str_Contains($Pattern, '*') && Preg_Match($this->_Regex($Pattern), $Candidate))
        Return $Cmp;
    Return Null;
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

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root)
  {
    $Cmp=$this->Fields['']?? $Root->ByType($Root->TypeName($Expected));
    Return $Cmp->_Diff($Expected, $Actual, $Path, $Seen, $Root);
  }

  //****************************************************************
  // Configuration

  Protected Function _ApplyArgs(Array $Args):Void
  {
    ForEach($Args As $Key=>$Value)
      If(!In_Array($Key, ['Types', 'Fields', 'Skip', 'Type']))
        $this->_Option($Key, $Value);
    ForEach(['Types', 'Fields', 'Skip', 'Type'] As $Key)
      If(IsSet($Args[$Key]))
        $this->_Option($Key, $Args[$Key]);
  }

  Protected Function _Option(String $Key, $Value):Void
  {
    If($Key==='Type')
    {
      $this->Fields['']=Self::Cast($Value);
      Return;
    }
    Match($Key)
    {
      'Delta'        =>$this->_SetOption(['Int', 'Float']          , 'Delta'        , $Value),
      'Strict'       =>$this->_SetOption(['Int', 'Float', 'String'], 'Strict'       , $Value),
      'CaseSensitive'=>$this->_SetOption(['String']               , 'CaseSensitive', $Value),
      'Trim'         =>$this->_SetOption(['String']               , 'Trim'         , $Value),
      'Identity'     =>$this->_SetOption(['Object']               , 'Identity'     , $Value),
      'Types'        =>$this->_ApplyRules($this->Types , $Value),
      'Fields'       =>$this->_ApplyRules($this->Fields, $Value),
      'Skip'         =>$this->_ApplySkip ($Value),
      default        =>Null,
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

  //****************************************************************

  Protected Function _Regex(String $Pattern):String
  {
    Return $this->Regex[$Pattern]??=$this->_MakeRegex($Pattern);
  }

  Protected Function _MakeRegex(String $Pattern):String
  {
    $Parts=Array_Map(Fn($v)=>$v==='*'? '[^.]+':Preg_Quote($v, '/'), Explode('.', $Pattern));
    Return '/^'.Implode('\.', $Parts).'$/';
  }
}
