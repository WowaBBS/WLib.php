<?
NameSpace WLib\UnitTest\Expect\Type;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Is Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Type';
  Const Name ='Is';
  Const Names=['Is'];

  Const T_Number    =1;
  Const T_Int       =2;
  Const T_Float     =3;
  Const T_String    =4;
  Const T_Bool      =5;
  Const T_Null      =6;
  Const T_Array     =7;
  Const T_Map       =8;
  Const T_List      =9;
  Const T_Object    =10;
  Const T_Resource  =11;
  Const T_Callable  =12;
  Const T_Iterable  =13;
  Const T_Countable =14;
  Const T_Scalar    =15;
  Const T_Numeric   =16;

  Static $TypeCodes=[
    'Number'          =>Self::T_Number   ,
    'Int'             =>Self::T_Int      ,
    'Integer'         =>Self::T_Int      ,
    'Float'           =>Self::T_Float    ,
    'Double'          =>Self::T_Float    ,
    'String'          =>Self::T_String   ,
    'Bool'            =>Self::T_Bool     ,
    'Boolean'         =>Self::T_Bool     ,
    'Null'            =>Self::T_Null     ,
    'Array'           =>Self::T_Array    ,
    'Map'             =>Self::T_Map      ,
    'List'            =>Self::T_List     ,
    'Object'          =>Self::T_Object   ,
    'Resource'        =>Self::T_Resource ,
    'Callable'        =>Self::T_Callable ,
    'Iterable'        =>Self::T_Iterable ,
    'Countable'       =>Self::T_Countable,
    'Scalar'          =>Self::T_Scalar   ,
    'Numeric'         =>Self::T_Numeric  ,
  ];

  Var $Types  =[];
  Var $Codes  =[];
  Var $Classes=[];

  Function __Construct(Array $Args=[])
  {
    $Types=$Args['Types']?? [];
    If(!Is_Array($Types) || !$Types)
      Throw New \InvalidArgumentException('At least one type required');
    $Codes  =[];
    $Classes=[];
    ForEach($Types As $Type)
    {
      If(!Is_String($Type))
        Throw New \InvalidArgumentException('Type or class name must be a string');
      $Code=Self::$TypeCodes[$Type]?? Null;
      If($Code!==Null)
        $Codes[]=$Code;
      ElseIf(Class_Exists($Type) || Interface_Exists($Type))
        $Classes[]=$Type;
      Else
        Throw New \InvalidArgumentException('Unknown type or class '.$Type);
    }
    $this->Types  =$Types;
    $this->Codes  =$Codes;
    $this->Classes=$Classes;
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['Types'=>$Args]);
  }

  Static Function KnownTypes():Array
  {
    Return Array_Keys(Self::$TypeCodes);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    $Type=GetType($Actual);
    ForEach($this->Codes As $Code)
    {
      If(Match($Code)
      {
        Self::T_Number    =>$Type==='integer' || $Type==='double',
        Self::T_Int       =>$Type==='integer',
        Self::T_Float     =>$Type==='double',
        Self::T_String    =>$Type==='string',
        Self::T_Bool      =>$Type==='boolean',
        Self::T_Null      =>$Type==='NULL',
        Self::T_Array     =>$Type==='array',
        Self::T_Map       =>$Type==='array' && !Array_Is_List($Actual),
        Self::T_List      =>$Type==='array' && Array_Is_List($Actual),
        Self::T_Object    =>$Type==='object',
        Self::T_Resource  =>$Type==='resource',
        Self::T_Callable  =>Is_Callable($Actual),
        Self::T_Iterable  =>Is_Iterable($Actual),
        Self::T_Countable =>Is_Countable($Actual),
        Self::T_Scalar    =>Is_Scalar($Actual),
        Self::T_Numeric   =>Is_Numeric($Actual),
        default           =>False,
      })
        Return $this->_Pass();
    }
    If($this->Classes && $Type==='object')
      ForEach($this->Classes As $Class)
        If($Actual InstanceOf $Class)
          Return $this->_Pass();
    Return TCompareDiff::Make($Path, $this, $Actual,
      ['expected type ', Implode('|', $this->Types), ', got ', $Type]);
  }

  Function Describe():Array { Return [Implode('|', $this->Types)]; }

  Function ToArray():Array { Return Array_Merge([Self::Name], $this->Types); }
}
